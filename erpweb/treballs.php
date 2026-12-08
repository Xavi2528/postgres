<?php
// 2.608 (08/12/2026, l'usuari: «Trabajos a realizar… como un terminal PDA o tablet»): TREBALLS A FER, la part de l'Oficina (Empresa › Treballs a fer).
// S'hi apunta què s'ha de fer, on i/o qui, el dia, l'hora i si es repeteix; es fa des de la tauleta, PDA o mòbil (treballs_fer.php) i aquí es veu
// qui ho ha fet, on i quan, i què falta. 2.609: pestanya Articles: a quin lloc de preparació (cafeteria, cuina...) es demana cada un. Lògica: inc/treballs.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
if (!empty($_SESSION['obrador'])) { header('Location: treballs_fer.php'); exit; }
if (!pot_entrar('treballs.php')) { header('Location: inici.php'); exit; }
require __DIR__ . '/inc/appcc.php';
require __DIR__ . '/inc/treballs.php';
const TB_DIES = [1 => 'dl', 2 => 'dt', 3 => 'dc', 4 => 'dj', 5 => 'dv', 6 => 'ds', 7 => 'dg'];
tb_taules();
$avui = date('Y-m-d'); $LLOCS = appcc_botigues(); unset($LLOCS[0]);
$msg = ''; $err = ''; $id = (int)($_GET['id'] ?? 0); $nou = isset($_GET['nou']); $v = in_array($_GET['v'] ?? '', ['hist', 'tots', 'arts'], true) ? $_GET['v'] : 'ara';
$data = fn($x): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$x) ? (string)$x : null;
$esPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($esPost) {
    csrf_check();
    try {
        if (($_POST['accio'] ?? '') === 'prep') {   // 2.609: «Demanar a» de molts articles de cop
            $v = 'arts'; $P = tb_prep(); $n = 0; db()->beginTransaction();
            foreach ((array)($_POST['pr'] ?? []) as $c => $x) { $x = (int)$x; if ($x && !isset($P[$x])) continue; $n += ex('UPDATE articles SET art_prep = ? WHERE art_cod = ? AND COALESCE(art_prep, 0) <> ' . $x, [$x ?: null, (int)$c]); }
            db()->commit(); if ($n) registre('article', "demanar a: $n articles");
            header('Location: treballs.php?' . http_build_query(['v' => 'arts', 'gru' => (string)($_GET['gru'] ?? ''), 'pm' => (string)($_GET['pm'] ?? ''), 'q' => (string)($_GET['q'] ?? ''), 'ok' => 1])); exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['esborrar']) && $id) {   // si algú ja l'ha fet, es dona de baixa i es conserva l'historial
            $n = (string)(q1('SELECT nom FROM treball WHERE id = ?', [$id])['nom'] ?? '');
            if (q1('SELECT 1 x FROM treball_fet WHERE tre = ? LIMIT 1', [$id])) ex('UPDATE treball SET baixa = ? WHERE id = ?', [$avui, $id]); else ex('DELETE FROM treball WHERE id = ?', [$id]);
            registre('treball', 'esborrar ' . $id . ' ' . $n); header('Location: treballs.php?esb=1'); exit;
        }
        $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 80); if ($nom === '') throw new RuntimeException('Escriu què s\'ha de fer.');
        $treb = (int)($_POST['treb'] ?? 0) ?: null; $lloc = (int)($_POST['lloc'] ?? 0) ?: null;
        if (!$treb && !$lloc) throw new RuntimeException('Tria el lloc o el treballador.');
        $d = $data($_POST['data'] ?? ''); if (!$d) throw new RuntimeException('Posa el dia.');
        $hora = trim((string)($_POST['hora'] ?? '')); if ($hora !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) throw new RuntimeException('L\'hora no és correcta.');
        $rep = in_array($_POST['rep'] ?? '', ['D', 'S'], true) ? $_POST['rep'] : ''; $dies = $rep === 'S' ? implode('', array_intersect(array_map('strval', array_keys(TB_DIES)), array_map('strval', (array)($_POST['dies'] ?? [])))) : '';
        if ($rep === 'S' && $dies === '') throw new RuntimeException('Marca quins dies de la setmana.');
        $df = $rep !== '' ? $data($_POST['data_fi'] ?? '') : null; if ($df && $df < $d) throw new RuntimeException('La data final no pot ser abans de la d\'inici.');
        $vals = [$nom, trim((string)($_POST['descr'] ?? '')) ?: null, !empty($_POST['urg']) ? 1 : 0, $treb, $lloc, $d, $hora ?: null, $rep, $dies, $df];
        if ($id) ex('UPDATE treball SET nom = ?, descr = ?, urg = ?, treb = ?, lloc = ?, data = ?, hora = ?, rep = ?, dies = ?, data_fi = ? WHERE id = ?', array_merge($vals, [$id]));
        else { ex('INSERT INTO treball (nom, descr, urg, treb, lloc, data, hora, rep, dies, data_fi, creat, usuari) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40)])); $id = (int)db()->lastInsertId(); }
        registre('treball', 'desar ' . $id . ' ' . $nom); header('Location: treballs.php?id=' . $id . '&ok=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb treballs: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); $nou = !$id && $v !== 'arts'; }
}
if (isset($_GET['ok'])) $msg = 'Desat.'; if (isset($_GET['esb'])) $msg = 'Treball esborrat.';
$f = []; if ($id) { $f = q1('SELECT * FROM treball WHERE id = ?', [$id]) ?? []; if (!$f) { $id = 0; $err = $err ?: t('Aquest treball no existeix.'); } }
$fitxa = $id || $nou; $trebs = []; foreach (q('SELECT g_cod, g_des FROM trabajo WHERE g_baja IS NULL OR g_baja > CURDATE() ORDER BY g_des') as $x) $trebs[(int)$x['g_cod']] = trim((string)$x['g_des']);
$dm = fn($x): string => $x ? date('d/m/Y', strtotime((string)$x)) : ''; $hm = fn($x): string => $x ? date('d/m H:i', strtotime((string)$x)) : '';
$nLloc = fn($l): string => $l ? (string)($LLOCS[(int)$l] ?? $l) : '';
$quan = function (array $r) use ($dm): string {
    $h = $r['hora'] ? ' · ' . $r['hora'] : ''; if ($r['rep'] === '') return $dm($r['data']) . $h;
    return ($r['rep'] === 'D' ? t('Cada dia') : implode(' ', array_map(fn($k) => t(TB_DIES[(int)$k]), str_split((string)$r['dies'])))) . $h . ($r['data_fi'] ? ' · ' . t('fins al') . ' ' . $dm($r['data_fi']) : '');
};
$EST = ['' => ['', 'Per fer'], 'E' => ['▶ ', 'En marxa'], 'F' => ['✔ ', 'Fet'], 'N' => ['✖ ', 'No s\'ha pogut fer'], '-' => ['✖ ', 'Ningú no ho va fer']];
head('Treballs a fer');
finestra('Treballs a fer', 'apunt', array_values(array_filter([
    ['nou', 'Nou treball', 'href:treballs.php?nou=1'],
    $fitxa || $v === 'arts' ? ['desar', 'Desar (Ctrl+S)', 'submit:desar'] : null,
    $id && empty($f['baixa']) ? ['esborrar', 'Esborrar', 'id:besb'] : null,
    $fitxa ? ['llistat', 'Llista de treballs', 'href:treballs.php'] : null,
    ['inf', 'INF', 'id:tbinfb'],
    ['sortir', 'Sortir', 'href:' . ($fitxa ? 'treballs.php' : 'inici.php')],
])), ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '')); ?>
<div id="tbinf" class="tbinf" hidden><?php foreach ([
    'Apunta què s\'ha de fer, el dia i, si vols, l\'hora. Es pot repetir cada dia o uns dies de la setmana.',
    'Lloc: surt a la tauleta, PDA o mòbil d\'aquella botiga o obrador, i el fa qui hi sigui. Treballador: només el veu aquella persona en el seu aparell; si també tries el lloc, surt a la tauleta de la paret amb el seu nom.',
    'Colors: vermell = tard o urgent, taronja = per fer, verd = fet.',
    'Per obrir un aparell: Empresa › Terminal, marca «PDA, mòbil o tauleta (Treballs a fer)» i tria el lloc, què rep i si és a la paret o el porta una persona.',
    'Comandes de la Caixa: si la botiga té un aparell que les rep, en aparcar un tiquet la Caixa demana la taula i les condicions, i surt a l\'aparell per ordre d\'arribada.',
    'Articles: tria a quin lloc es demana cada article (cafeteria, cuina...). En blanc, la Caixa no l\'envia si no es diu. Els llocs i les condicions (amb sucre, sense sucre...) s\'obren amb els botons o a General › Arxius Generals.',
] as $x) echo '<p>' . h(t($x)) . '</p>'; ?></div>
<script>document.getElementById('tbinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('tbinf'); p.hidden = !p.hidden; };</script>
<?php if (!$fitxa):
    $fl = (int)($_GET['lloc'] ?? 0); $ft = (int)($_GET['treb'] ?? 0); $d1 = $data($_GET['d1'] ?? '') ?? date('Y-m-d', strtotime('-7 day')); $d2 = min($avui, $data($_GET['d2'] ?? '') ?? $avui);
    if ($d1 > $d2) $d1 = $d2; if ($d1 < ($mn = date('Y-m-d', strtotime("$d2 -92 day")))) $d1 = $mn;   // com a molt, tres mesos de cop ?>
<form method="get" class="fila tbfil"><?php foreach (['ara' => 'Ara', 'hist' => 'Historial', 'tots' => 'Tots els treballs', 'arts' => 'Articles'] as $k => $x) echo '<a class="btn' . ($k === $v ? '' : ' sec') . '" href="treballs.php?v=' . $k . '">' . h(t($x)) . '</a>'; ?>
 <?php if ($v !== 'arts'): ?><input type="hidden" name="v" value="<?= $v ?>">
 <label class="c"><span><?= h(t('Lloc')) ?></span><select name="lloc" onchange="this.form.submit()"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($LLOCS as $k => $x) echo '<option value="' . $k . '"' . ($k === $fl ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Treballador')) ?></span><select name="treb" onchange="this.form.submit()"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($trebs as $k => $x) echo '<option value="' . $k . '"' . ($k === $ft ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
 <?php if ($v === 'hist'): ?><label class="c"><span><?= h(t('Del')) ?></span><input type="date" name="d1" value="<?= h($d1) ?>"></label><label class="c"><span><?= h(t('al')) ?></span><input type="date" name="d2" value="<?= h($d2) ?>"></label><button><?= h(t('Veure')) ?></button><?php endif; ?>
 <a class="btn sec" href="treballs_fer.php?tie=<?= $fl ?>">📋 <?= h(t('Veure-ho com a la tauleta')) ?></a>
 <?php else: $PR = tb_prep(); $gru = (string)($_GET['gru'] ?? ''); $pm = (string)($_GET['pm'] ?? ''); $cq = trim((string)($_GET['q'] ?? '')); ?><input type="hidden" name="v" value="arts">
 <label class="c"><span><?= h(t('Grup Article')) ?></span><select name="gru"><option value=""><?= h(t('Tots')) ?></option><?php foreach (f_opciones('gart') as $k => $x) echo '<option value="' . h((string)$k) . '"' . ((string)$k === $gru ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Demanar a')) ?></span><select name="pm"><option value=""><?= h(t('Tots')) ?></option><option value="0"<?= $pm === '0' ? ' selected' : '' ?>><?= h(t('Sense marcar')) ?></option><?php foreach ($PR as $k => $x) echo '<option value="' . $k . '"' . ((string)$k === $pm ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Article')) ?></span><input type="search" name="q" value="<?= h($cq) ?>" style="width:14ch"></label><button><?= h(t('Veure')) ?></button>
 <a class="btn sec" href="fitxes_tpv.php?t=prep">🍳 <?= h(t('Llocs de preparació')) ?></a><a class="btn sec" href="fitxes_tpv.php?t=cond">☕ <?= h(t('Condicions dels articles')) ?></a><?php endif; ?></form>
<?php
    $w = []; $p = []; if ($fl) { $w[] = 't.lloc = ?'; $p[] = $fl; }
    if ($ft && $v !== 'hist') { $w[] = 't.treb = ?'; $p[] = $ft; }
    $cap = function (array $cs): void { echo '<div class="rej" style="max-height:none"><table><thead><tr>'; foreach ($cs as $c) echo '<th>' . h(t($c)) . '</th>'; echo '</tr></thead><tbody>'; };
    $fi = function (bool $buit, int $n, string $tx): void { if ($buit) echo '<tr><td colspan="' . $n . '" class="mut">' . h(t($tx)) . '</td></tr>'; echo '</tbody></table></div>'; };
    if ($v === 'ara') {
        $ll = tb_ara(implode(' AND ', $w), $p); usort($ll, fn($a, $b) => in_array($a['e'], ['F', 'N'], true) <=> in_array($b['e'], ['F', 'N'], true));
        $cap(['Estat', 'Quan', 'Treball', 'Lloc', 'Treballador', 'Qui', 'Comentari']);
        foreach ($ll as $r) { $fe = $r['fet'] ?? []; $tanc = in_array($r['e'], ['F', 'N'], true); $qui = $tanc ? $fe['fi_nom'] . ' · ' . $hm($fe['fi']) : ($r['e'] === 'E' ? $fe['ini_nom'] . ' · ' . $hm($fe['ini']) : '');
            echo '<tr data-url="treballs.php?id=' . (int)$r['id'] . '" class="' . ($r['e'] === 'F' ? 'tbv' : ($r['tard'] || $r['urg'] || $r['e'] === 'N' ? 'tbr' : 'tbt')) . '"><td><b>' . ($r['tard'] ? '⏰ ' . h(t('TARD')) . ' · ' : '') . h($EST[$r['e']][0] . t($EST[$r['e']][1])) . '</b></td><td>' . h($dm($r['dia']) . ($r['hora'] ? ' · ' . $r['hora'] : '')) . '</td><td>' . ($r['urg'] ? '<b>' . h(t('URGENT')) . '</b> · ' : '') . h($r['nom']) . '</td><td>' . h($nLloc($r['lloc'])) . '</td><td>' . h(trim((string)$r['treb_nom'])) . '</td><td>' . h($qui) . ($r['e'] && !empty($fe['lloc']) ? '<br><small>' . h($fe['lloc']) . '</small>' : '') . '</td><td>' . h((string)($fe['com'] ?? '')) . '</td></tr>'; }
        $fi(!$ll, 7, 'No hi ha res per fer.');
    } elseif ($v === 'hist') {
        // els fets entre dates i, dels que es repeteixen, els dies passats que ningú no va fer
        $ts = []; foreach (q('SELECT t.* FROM treball t' . ($w ? ' WHERE ' . implode(' AND ', $w) : ''), $p) as $r) $ts[(int)$r['id']] = $r;
        $ll = []; $ja = [];
        foreach (q('SELECT * FROM treball_fet WHERE data BETWEEN ? AND ? OR DATE(fi) BETWEEN ? AND ?', [$d1, $d2, $d1, $d2]) as $x) { $ja[$x['tre'] . '|' . $x['data']] = 1; if (isset($ts[(int)$x['tre']]) && (!$ft || $ft === (int)$x['fi_treb'] || $ft === (int)$x['ini_treb'])) $ll[] = [$x['data'], (string)$x['estat'], $ts[(int)$x['tre']], $x]; }
        foreach ($ts as $r) if ($r['rep'] !== '' && (!$ft || $ft === (int)$r['treb'])) for ($d = max($d1, (string)$r['data']); $d <= $d2 && $d < $avui; $d = date('Y-m-d', strtotime("$d +1 day"))) if (!isset($ja[$r['id'] . '|' . $d]) && tb_toca($r, $d) && tb_dia($r, $avui) !== $d) $ll[] = [$d, '-', $r, []];
        usort($ll, fn($a, $b) => [$b[0], $b[3]['fi'] ?? '', $b[2]['id']] <=> [$a[0], $a[3]['fi'] ?? '', $a[2]['id']]);
        $cap(['Dia', 'Treball', 'Lloc', 'Estat', 'Començat', 'Acabat', 'On', 'Comentari']);
        foreach (array_slice($ll, 0, 1000) as [$d, $e, $r, $x]) echo '<tr data-url="treballs.php?id=' . (int)$r['id'] . '" class="' . ($e === 'F' ? 'tbv' : ($e === 'E' ? 'tbt' : 'tbr')) . '"><td>' . h($dm($d) . ($r['hora'] ? ' · ' . $r['hora'] : '')) . '</td><td>' . h($r['nom']) . '</td><td>' . h($nLloc($r['lloc'])) . '</td><td><b>' . h($EST[$e][0] . t($EST[$e][1])) . '</b></td><td>' . h(!empty($x['ini']) ? $x['ini_nom'] . ' · ' . $hm($x['ini']) : '') . '</td><td>' . h(!empty($x['fi']) ? $x['fi_nom'] . ' · ' . $hm($x['fi']) : '') . '</td><td>' . h((string)($x['lloc'] ?? '')) . '</td><td>' . h((string)($x['com'] ?? '')) . '</td></tr>';
        $fi(!$ll, 8, 'No hi ha cap treball entre aquestes dates.');
        if (count($ll) > 1000) echo '<p class="mut">' . h(t('Només surten els 1000 últims: posa menys dies.')) . '</p>';
    } elseif ($v === 'tots') {
        $ll = q('SELECT t.*, f.estat fe FROM treball t LEFT JOIN treball_fet f ON t.rep = \'\' AND f.tre = t.id AND f.data = t.data WHERE t.baixa IS NULL' . ($w ? ' AND ' . implode(' AND ', $w) : '') . ' ORDER BY t.rep = \'\', t.data DESC, t.id DESC LIMIT 1000', $p);
        $cap(['Treball', 'Quan', 'Lloc', 'Treballador', 'Estat']);
        foreach ($ll as $r) { $ac = $r['rep'] !== '' && $r['data_fi'] && $r['data_fi'] < $avui; echo '<tr data-url="treballs.php?id=' . (int)$r['id'] . '"><td>' . ($r['urg'] ? '<b>' . h(t('URGENT')) . '</b> · ' : '') . h($r['nom']) . '</td><td>' . h($quan($r)) . '</td><td>' . h($nLloc($r['lloc'])) . '</td><td>' . h($trebs[(int)$r['treb']] ?? '') . '</td><td>' . h($r['rep'] !== '' ? t($ac ? 'Acabat' : 'Es repeteix') : $EST[(string)$r['fe']][0] . t($EST[(string)$r['fe']][1])) . '</td></tr>'; }
        $fi(!$ll, 5, 'Encara no hi ha cap treball.');
    } else {   // 2.609: a quin lloc de preparació es demana cada article (com a molt 300 de cop: el servidor no accepta formularis més grans)
        $w = ['(art_baj IS NULL OR art_baj > ?)']; $p = [$avui];
        if ($gru !== '') { $w[] = 'art_gru = ?'; $p[] = (int)$gru; } if ($pm !== '') $w[] = 'COALESCE(art_prep, 0) = ' . (int)$pm;
        if ($cq !== '') { if (ctype_digit($cq)) { $w[] = 'art_cod = ?'; $p[] = (int)$cq; } else { $w[] = 'art_des LIKE ?'; $p[] = '%' . $cq . '%'; } }
        $ll = q('SELECT art_cod, art_des, art_prep FROM articles WHERE ' . implode(' AND ', $w) . ' ORDER BY art_des, art_cod LIMIT 301', $p); $mes = count($ll) > 300; $ll = array_slice($ll, 0, 300);
        $op = function (int $v) use ($PR): string { $o = '<option value="0"></option>'; foreach ($PR as $k => $x) $o .= '<option value="' . $k . '"' . ($k === $v ? ' selected' : '') . '>' . h($x) . '</option>'; return $o; }; ?>
<form method="post" id="fitxa" class="fitxa" action="treballs.php?<?= h(http_build_query(['v' => 'arts', 'gru' => $gru, 'pm' => $pm, 'q' => $cq])) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="prep">
<?php if ($mes) echo '<p class="mut">' . h(t('Només surten els 300 primers: tria un grup o busca l\'article.')) . '</p>'; ?>
<?php if ($ll): ?><p><label><?= h(t('Posar a tots els de la llista')) ?>: <select id="prtots"><option value="">—</option><option value="0"><?= h(t('Sense marcar')) ?></option><?php foreach ($PR as $k => $x) echo '<option value="' . $k . '">' . h($x) . '</option>'; ?></select></label></p><?php endif; ?>
<div class="rej" style="max-height:none"><table style="width:auto"><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Article')) ?></th><th><?= h(t('Demanar a')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) echo '<tr><td class="n">' . (int)$r['art_cod'] . '</td><td>' . h(trim((string)$r['art_des'])) . '</td><td><select class="prs" name="pr[' . (int)$r['art_cod'] . ']">' . $op((int)$r['art_prep']) . '</select></td></tr>';
      if (!$ll) echo '<tr><td colspan="3" class="mut">' . h(t('Cap article.')) . '</td></tr>'; ?></tbody></table></div></form>
<script>(function () { var t = document.getElementById('prtots'); if (t) t.onchange = function () { if (t.value === '') return; [].forEach.call(document.querySelectorAll('.prs'), function (s) { s.value = t.value; s.dispatchEvent(new Event('change', {bubbles: true})); }); }; })();</script>
<?php }
else:
    $g = fn(string $k, $def = '') => $esPost ? ($_POST[$k] ?? '') : ($f[$k] ?? $def); $rep = (string)$g('rep'); $dies = $esPost ? implode('', (array)($_POST['dies'] ?? [])) : (string)($f['dies'] ?? ''); ?>
<form method="post" id="fitxa" class="fitxa tbfx" action="treballs.php<?= $id ? '?id=' . $id : '?nou=1' ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<?php if (!empty($f['baixa'])) echo '<p class="err">' . h(t('Esborrat el') . ' ' . $dm($f['baixa'])) . '</p>'; ?>
<label class="tbl"><span><?= h(t('Què s\'ha de fer')) ?></span><input name="nom" maxlength="80" required value="<?= h((string)$g('nom')) ?>"<?= $nou ? ' autofocus' : '' ?>></label>
<label class="tbl"><span><?= h(t('Instruccions')) ?></span><textarea name="descr" rows="4"><?= h((string)$g('descr')) ?></textarea></label>
<label class="tbl"><span><?= h(t('Lloc')) ?></span><select name="lloc"><option value="">—</option><?php foreach ($LLOCS as $k => $x) echo '<option value="' . $k . '"' . ($k === (int)$g('lloc') ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
<label class="tbl"><span><?= h(t('Treballador')) ?></span><select name="treb"><option value=""><?= h(t('Qui hi sigui')) ?></option><?php $tv = (int)$g('treb'); if ($tv && !isset($trebs[$tv])) echo '<option value="' . $tv . '" selected>' . $tv . '</option>'; foreach ($trebs as $k => $x) echo '<option value="' . $k . '"' . ($k === $tv ? ' selected' : '') . '>' . h($x) . '</option>'; ?></select></label>
<div class="tbl"><span><?= h(t('Dia')) ?></span><div class="tbx"><input type="date" name="data" required value="<?= h((string)$g('data', $avui)) ?>"> <label><?= h(t('Hora')) ?> <input type="time" name="hora" value="<?= h((string)$g('hora')) ?>"></label> <label><input type="checkbox" name="urg" value="1"<?= $g('urg') ? ' checked' : '' ?>> <b><?= h(t('URGENT')) ?></b></label></div></div>
<div class="tbl"><span><?= h(t('Es repeteix')) ?></span><div class="tbx" id="tbrep"><?php foreach (['' => 'No', 'D' => 'Cada dia', 'S' => 'Dies de la setmana'] as $k => $x) echo '<label><input type="radio" name="rep" value="' . $k . '"' . ($k === $rep ? ' checked' : '') . '> ' . h(t($x)) . '</label>'; ?></div></div>
<div class="tbl" id="tbdies"><span><?= h(t('Quins dies')) ?></span><div class="tbx"><?php foreach (TB_DIES as $k => $x) echo '<label><input type="checkbox" name="dies[]" value="' . $k . '"' . (strpos($dies, (string)$k) !== false ? ' checked' : '') . '> ' . h(t($x)) . '</label>'; ?></div></div>
<div class="tbl" id="tbfi"><span><?= h(t('Fins al')) ?></span><div class="tbx"><input type="date" name="data_fi" value="<?= h((string)$g('data_fi')) ?>"> <small><?= h(t('En blanc = sense final')) ?></small></div></div>
</form>
<?php if ($id): $hs = q('SELECT * FROM treball_fet WHERE tre = ? ORDER BY data DESC LIMIT 60', [$id]); if ($hs): ?>
<div class="rej" style="max-height:none;margin-top:12px"><table><thead><tr><?php foreach (['Dia', 'Estat', 'Començat', 'Acabat', 'On', 'Comentari'] as $x) echo '<th>' . h(t($x)) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($hs as $x) echo '<tr class="' . ($x['estat'] === 'F' ? 'tbv' : ($x['estat'] === 'E' ? 'tbt' : 'tbr')) . '"><td>' . h($dm($x['data'])) . '</td><td><b>' . h($EST[$x['estat']][0] . t($EST[$x['estat']][1])) . '</b></td><td>' . h($x['ini'] ? $x['ini_nom'] . ' · ' . $hm($x['ini']) : '') . '</td><td>' . h($x['fi'] ? $x['fi_nom'] . ' · ' . $hm($x['fi']) : '') . '</td><td>' . h((string)$x['lloc']) . '</td><td>' . h((string)$x['com']) . '</td></tr>'; ?></tbody></table></div>
<?php endif; ?><form method="post" id="fesb" action="treballs.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="esborrar" value="1"></form><?php endif; ?>
<script>
(function () {
  var r = document.getElementById('tbrep'), pinta = function () { var v = r.querySelector('input:checked'); v = v ? v.value : ''; document.getElementById('tbdies').hidden = v !== 'S'; document.getElementById('tbfi').hidden = v === ''; };
  r.addEventListener('change', pinta); pinta();
  var be = document.getElementById('besb');
  if (be) be.addEventListener('click', function () { window.erpPregunta(<?= json_encode(t('Esborrar aquest treball?')) ?>).then(function (s) { if (s) document.getElementById('fesb').submit(); }); });
})();
</script>
<?php endif; ?>
<style>
.tbinf{border:2px solid #9cc2e5;background:#f3f9ff;border-radius:8px;padding:6px 14px;margin:4px 0 8px;max-width:900px}.tbinf p{margin:6px 0}
.tbfil{gap:8px 10px;margin:4px 0 8px;align-items:center;flex-wrap:wrap}.tbfil a.btn,.tbfil button{color:#000;background:#fff;border:1px solid #8a5a1f}.tbfil a.btn:not(.sec){background:#c8e9cb;border-color:#2e7d32;font-weight:700}tr[data-url]{cursor:pointer}
tr.tbr td{background:#ffe0e2}tr.tbt td{background:#fff0d9}tr.tbv td{background:#def3df}
.tbfx{max-width:720px}.tbl{display:grid;grid-template-columns:9em 1fr;gap:8px;align-items:center;margin:0 0 8px}.tbl[hidden]{display:none}.tbl>span{font-weight:600}.tbl>input,.tbl>select,.tbl>textarea{width:100%;box-sizing:border-box;padding:5px}
.tbx{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center}.tbx label{display:inline-flex;gap:5px;align-items:center}
@media (max-width:600px){.tbl{grid-template-columns:1fr;gap:2px}}
</style>
<?php finestra_fi(); foot();
